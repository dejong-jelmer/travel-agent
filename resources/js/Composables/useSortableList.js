import { onBeforeUnmount, toRaw, watch } from 'vue';
import Sortable from 'sortablejs';

// Lets the rows of a list in a form be dragged by their handle, and moves the item in `items` along. Sortable moves the
// dragged element itself; it is put back right away, so Vue stays the only one moving elements. The list element can
// come and go with the empty state.
export function useSortableList(listRef, handle, items) {
    let sortable = null;

    watch(listRef, (element) => {
        sortable?.destroy();
        sortable = element
            ? Sortable.create(element, {
                  handle,
                  animation: 150,
                  onEnd: ({ item, from, oldIndex, newIndex }) => {
                      if (oldIndex === newIndex) {
                          return;
                      }

                      // Put it back between its old siblings. Not with appendChild: Vue keeps an empty text node at
                      // the end of the list, and an element after it would be out of Vue's reach.
                      item.remove();
                      const siblings = [...from.children];
                      siblings[oldIndex] ? siblings[oldIndex].before(item) : siblings[siblings.length - 1].after(item);

                      const list = typeof items === 'function' ? items() : items;
                      list.splice(newIndex, 0, ...list.splice(oldIndex, 1));
                  },
              })
            : null;
    }, { flush: 'post' });

    onBeforeUnmount(() => sortable?.destroy());
}

// Rows without an id get a key of their own for as long as the page is open, so Vue can follow them while they move
export function useRowKeys() {
    const keys = new WeakMap();
    let last = 0;

    return (row) => {
        const raw = toRaw(row);
        if (!keys.has(raw)) {
            keys.set(raw, ++last);
        }
        return keys.get(raw);
    };
}
